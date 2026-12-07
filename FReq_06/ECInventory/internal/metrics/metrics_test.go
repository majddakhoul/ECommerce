package metrics

import (
	"net/http/httptest"
	"strings"
	"testing"
)

func scrape(registry *Registry) (string, string) {
	recorder := httptest.NewRecorder()
	registry.Handler().ServeHTTP(recorder, httptest.NewRequest("GET", "/metrics", nil))
	return recorder.Body.String(), recorder.Header().Get("Content-Type")
}

func TestHandlerExposesCountersAndACumulativeHistogram(t *testing.T) {
	registry := NewRegistry()
	registry.ObserveRPC("GetStock", "OK", 0.004)
	registry.ObserveRPC("GetStock", "OK", 0.2)
	registry.ObserveRPC("ReserveStock", "Internal", 1.3)

	body, contentType := scrape(registry)

	if !strings.HasPrefix(contentType, "text/plain; version=0.0.4") {
		t.Errorf("unexpected content type %q", contentType)
	}

	for _, want := range []string{
		`ecommerce_inventory_rpc_requests_total{code="OK",rpc="GetStock"} 2`,
		`ecommerce_inventory_rpc_requests_total{code="Internal",rpc="ReserveStock"} 1`,
		`ecommerce_inventory_rpc_errors_total{code="Internal",rpc="ReserveStock"} 1`,
		`ecommerce_inventory_rpc_duration_seconds_bucket{le="0.005",rpc="GetStock"} 1`,
		`ecommerce_inventory_rpc_duration_seconds_bucket{le="0.25",rpc="GetStock"} 2`,
		`ecommerce_inventory_rpc_duration_seconds_bucket{le="+Inf",rpc="GetStock"} 2`,
		`ecommerce_inventory_rpc_duration_seconds_count{rpc="GetStock"} 2`,
	} {
		if !strings.Contains(body, want) {
			t.Errorf("metrics output is missing %q\n%s", want, body)
		}
	}
}

func TestSuccessfulCallsAreNotCountedAsErrors(t *testing.T) {
	registry := NewRegistry()
	registry.ObserveRPC("GetStock", "OK", 0.01)

	body, _ := scrape(registry)

	if strings.Contains(body, `ecommerce_inventory_rpc_errors_total{`) {
		t.Errorf("an OK call must not create an error series\n%s", body)
	}
}

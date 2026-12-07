package grpcapi

import (
	"context"
	"net/http/httptest"
	"strings"
	"testing"

	"google.golang.org/grpc"
	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/metadata"
	"google.golang.org/grpc/status"

	"ecinventory/internal/events"
	"ecinventory/internal/metrics"
)

func seenCorrelationID(t *testing.T, ctx context.Context) string {
	t.Helper()
	var seen string
	handler := func(ctx context.Context, req any) (any, error) {
		seen = events.CorrelationIDFromContext(ctx)
		return nil, nil
	}
	if _, err := CorrelationID()(ctx, nil, &grpc.UnaryServerInfo{}, handler); err != nil {
		t.Fatal(err)
	}
	return seen
}

func TestCorrelationIDInterceptorStoresTheIncomingMetadataValue(t *testing.T) {
	ctx := metadata.NewIncomingContext(context.Background(), metadata.Pairs(correlationHeader, "a1b2c3"))

	if got := seenCorrelationID(t, ctx); got != "a1b2c3" {
		t.Fatalf("expected a1b2c3, got %q", got)
	}
}

func TestCorrelationIDInterceptorLeavesTheContextEmptyWithoutMetadata(t *testing.T) {
	if got := seenCorrelationID(t, context.Background()); got != "" {
		t.Fatalf("expected no correlation id, got %q", got)
	}
}

func TestMetricsInterceptorRecordsTheCallAndItsStatusCode(t *testing.T) {
	registry := metrics.NewRegistry()
	info := &grpc.UnaryServerInfo{FullMethod: "/inventory.v1.InventoryService/GetStock"}
	failing := func(ctx context.Context, req any) (any, error) {
		return nil, status.Error(codes.NotFound, "missing")
	}

	_, _ = Metrics(registry)(context.Background(), nil, info, failing)

	recorder := httptest.NewRecorder()
	registry.Handler().ServeHTTP(recorder, httptest.NewRequest("GET", "/metrics", nil))
	body := recorder.Body.String()

	for _, want := range []string{
		`ecommerce_inventory_rpc_requests_total{code="NotFound",rpc="GetStock"} 1`,
		`ecommerce_inventory_rpc_errors_total{code="NotFound",rpc="GetStock"} 1`,
	} {
		if !strings.Contains(body, want) {
			t.Errorf("metrics output is missing %q\n%s", want, body)
		}
	}
}

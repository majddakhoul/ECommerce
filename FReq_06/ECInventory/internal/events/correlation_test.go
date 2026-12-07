package events

import (
	"context"
	"encoding/json"
	"strings"
	"testing"
)

func TestCorrelationIDRoundTripsThroughTheContext(t *testing.T) {
	ctx := WithCorrelationID(context.Background(), "a1b2c3")

	if got := CorrelationIDFromContext(ctx); got != "a1b2c3" {
		t.Fatalf("expected a1b2c3, got %q", got)
	}
	if got := CorrelationIDFromContext(context.Background()); got != "" {
		t.Fatalf("expected empty, got %q", got)
	}
}

func TestCorrelationIDIsOnlySerializedWhenPresent(t *testing.T) {
	withID, _ := json.Marshal(Event{CorrelationID: "a1b2c3"})
	without, _ := json.Marshal(Event{})

	if !strings.Contains(string(withID), `"correlation_id":"a1b2c3"`) {
		t.Errorf("correlation_id missing from %s", withID)
	}
	if strings.Contains(string(without), "correlation_id") {
		t.Errorf("an empty correlation_id must be omitted: %s", without)
	}
}

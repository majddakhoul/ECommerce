package logging

import (
	"bytes"
	"encoding/json"
	"testing"
)

func decode(t *testing.T, raw []byte) map[string]any {
	t.Helper()
	var line map[string]any
	if err := json.Unmarshal(bytes.TrimSpace(raw), &line); err != nil {
		t.Fatalf("log line is not one JSON object: %v: %s", err, raw)
	}
	return line
}

func TestLineUsesTheSameFieldNamesAsTheLaravelLogs(t *testing.T) {
	var out bytes.Buffer

	New(&out).Info("rpc", "rpc", "ReserveStock", "correlation_id", "abc-123-def-456")

	line := decode(t, out.Bytes())

	if line["level"] != "info" {
		t.Fatalf("level = %v, want info", line["level"])
	}
	if line["message"] != "rpc" {
		t.Fatalf("message = %v, want rpc", line["message"])
	}
	if line["correlation_id"] != "abc-123-def-456" {
		t.Fatalf("correlation_id = %v", line["correlation_id"])
	}
	if _, ok := line["timestamp"]; !ok {
		t.Fatal("timestamp is missing")
	}
	if line["service"] != "inventory-service" {
		t.Fatalf("service = %v", line["service"])
	}
	for _, old := range []string{"time", "msg"} {
		if _, ok := line[old]; ok {
			t.Fatalf("slog default key %q must be renamed", old)
		}
	}
}

func TestEveryLevelIsLowerCase(t *testing.T) {
	var out bytes.Buffer
	logger := New(&out)

	logger.Warn("rejected")
	logger.Error("failed")

	lines := bytes.Split(bytes.TrimSpace(out.Bytes()), []byte("\n"))
	if len(lines) != 2 {
		t.Fatalf("got %d lines, want 2", len(lines))
	}
	if got := decode(t, lines[0])["level"]; got != "warn" {
		t.Fatalf("level = %v, want warn", got)
	}
	if got := decode(t, lines[1])["level"]; got != "error" {
		t.Fatalf("level = %v, want error", got)
	}
}

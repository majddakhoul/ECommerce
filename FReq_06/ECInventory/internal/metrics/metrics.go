package metrics

import (
	"fmt"
	"net/http"
	"sort"
	"strconv"
	"strings"
	"sync"
)

var buckets = []float64{0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10}

type counterVec struct {
	mu     sync.Mutex
	values map[string]float64
	labels map[string]map[string]string
}

func newCounterVec() *counterVec {
	return &counterVec{values: map[string]float64{}, labels: map[string]map[string]string{}}
}

func (c *counterVec) inc(lbls map[string]string) {
	key := signature(lbls)
	c.mu.Lock()
	defer c.mu.Unlock()
	c.values[key]++
	c.labels[key] = lbls
}

type histogramVec struct {
	mu      sync.Mutex
	buckets map[string][]uint64
	sums    map[string]float64
	counts  map[string]uint64
	labels  map[string]map[string]string
}

func newHistogramVec() *histogramVec {
	return &histogramVec{
		buckets: map[string][]uint64{},
		sums:    map[string]float64{},
		counts:  map[string]uint64{},
		labels:  map[string]map[string]string{},
	}
}

func (h *histogramVec) observe(lbls map[string]string, value float64) {
	key := signature(lbls)
	h.mu.Lock()
	defer h.mu.Unlock()

	counts, ok := h.buckets[key]
	if !ok {
		counts = make([]uint64, len(buckets))
		h.buckets[key] = counts
		h.labels[key] = lbls
	}

	for i, bound := range buckets {
		if value <= bound {
			counts[i]++
		}
	}

	h.sums[key] += value
	h.counts[key]++
}

func signature(labels map[string]string) string {
	names := make([]string, 0, len(labels))
	for name := range labels {
		names = append(names, name)
	}
	sort.Strings(names)

	var b strings.Builder
	for _, name := range names {
		b.WriteString(name)
		b.WriteByte('=')
		b.WriteString(labels[name])
		b.WriteByte('\x1f')
	}
	return b.String()
}

type Registry struct {
	requests *counterVec
	errors   *counterVec
	duration *histogramVec
}

func NewRegistry() *Registry {
	return &Registry{
		requests: newCounterVec(),
		errors:   newCounterVec(),
		duration: newHistogramVec(),
	}
}

func (r *Registry) ObserveRPC(method string, code string, durationSeconds float64) {
	r.requests.inc(map[string]string{"rpc": method, "code": code})
	r.duration.observe(map[string]string{"rpc": method}, durationSeconds)

	if code != "OK" {
		r.errors.inc(map[string]string{"rpc": method, "code": code})
	}
}

func (r *Registry) Handler() http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) {
		w.Header().Set("Content-Type", "text/plain; version=0.0.4; charset=utf-8")

		var b strings.Builder
		writeCounter(&b, "ecommerce_inventory_rpc_requests_total", "Total inventory gRPC calls handled, by rpc and status code", r.requests)
		writeCounter(&b, "ecommerce_inventory_rpc_errors_total", "Total inventory gRPC calls that returned a non-OK status", r.errors)
		writeHistogram(&b, "ecommerce_inventory_rpc_duration_seconds", "Inventory gRPC call duration in seconds", r.duration)

		_, _ = w.Write([]byte(b.String()))
	})
}

func writeCounter(b *strings.Builder, name, help string, c *counterVec) {
	c.mu.Lock()
	defer c.mu.Unlock()

	fmt.Fprintf(b, "# HELP %s %s\n# TYPE %s counter\n", name, help, name)
	for key, value := range c.values {
		writeSample(b, name, c.labels[key], formatFloat(value))
	}
}

func writeHistogram(b *strings.Builder, name, help string, h *histogramVec) {
	h.mu.Lock()
	defer h.mu.Unlock()

	fmt.Fprintf(b, "# HELP %s %s\n# TYPE %s histogram\n", name, help, name)
	for key, counts := range h.buckets {
		lbls := h.labels[key]

		for i, bound := range buckets {
			writeSample(b, name+"_bucket", withLabel(lbls, "le", formatFloat(bound)), strconv.FormatUint(counts[i], 10))
		}

		writeSample(b, name+"_bucket", withLabel(lbls, "le", "+Inf"), strconv.FormatUint(h.counts[key], 10))
		writeSample(b, name+"_sum", lbls, formatFloat(h.sums[key]))
		writeSample(b, name+"_count", lbls, strconv.FormatUint(h.counts[key], 10))
	}
}

func withLabel(base map[string]string, key, value string) map[string]string {
	out := make(map[string]string, len(base)+1)
	for k, v := range base {
		out[k] = v
	}
	out[key] = value
	return out
}

func writeSample(b *strings.Builder, name string, labels map[string]string, value string) {
	names := make([]string, 0, len(labels))
	for k := range labels {
		names = append(names, k)
	}
	sort.Strings(names)

	b.WriteString(name)
	b.WriteByte('{')
	for i, k := range names {
		if i > 0 {
			b.WriteByte(',')
		}
		b.WriteString(k)
		b.WriteString(`="`)
		b.WriteString(strings.ReplaceAll(labels[k], `"`, `\"`))
		b.WriteByte('"')
	}
	b.WriteString("} ")
	b.WriteString(value)
	b.WriteByte('\n')
}

func formatFloat(v float64) string {
	return strconv.FormatFloat(v, 'f', -1, 64)
}

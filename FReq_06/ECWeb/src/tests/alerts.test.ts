import { describe, expect, it } from "vitest";
import { toAlert, toAlertFeed } from "../Data/Mappers/mappers";
import type { Alert } from "../Domain/Models/Alert";
import { alertHeadline, bySeverity, worstSeverity } from "../Domain/Rules/alerts";

const dto = {
  fingerprint: "abc123",
  status: "firing" as const,
  alertname: "ServiceDown",
  severity: "critical",
  instance: "app2",
  summary: "ecommerce-app2 (app2) is not responding to scrapes",
  reason_for_threshold: "30s = 6 missed scrapes at a 5s interval",
  starts_at: "2026-12-01T10:00:00Z",
  received_at: "2026-12-01T10:00:40+00:00",
};

const alert = (overrides: Partial<Alert>): Alert => ({ ...toAlert(dto), ...overrides });

describe("alert mapping", () => {
  it("maps the API fields to the domain model", () => {
    expect(toAlert(dto)).toEqual({
      fingerprint: "abc123",
      status: "firing",
      name: "ServiceDown",
      severity: "critical",
      instance: "app2",
      summary: "ecommerce-app2 (app2) is not responding to scrapes",
      reason: "30s = 6 missed scrapes at a 5s interval",
      startsAt: "2026-12-01T10:00:00Z",
      receivedAt: "2026-12-01T10:00:40+00:00",
    });
  });

  it("treats an unknown severity as none", () => {
    expect(toAlert({ ...dto, severity: "page-everyone" }).severity).toBe("none");
  });

  it("maps both lists of the feed", () => {
    const feed = toAlertFeed({ firing: [dto], recent: [dto, { ...dto, status: "resolved" }] });
    expect(feed.firing).toHaveLength(1);
    expect(feed.recent.map((item) => item.status)).toEqual(["firing", "resolved"]);
  });
});

describe("alert rules", () => {
  it("sorts critical before warning and newest first inside a severity", () => {
    const sorted = bySeverity([
      alert({ name: "old warning", severity: "warning", receivedAt: "2026-12-01T10:00:00+00:00" }),
      alert({ name: "critical", severity: "critical", receivedAt: "2026-12-01T09:00:00+00:00" }),
      alert({ name: "new warning", severity: "warning", receivedAt: "2026-12-01T11:00:00+00:00" }),
    ]);
    expect(sorted.map((item) => item.name)).toEqual(["critical", "new warning", "old warning"]);
  });

  it("reports the worst severity, or null when nothing fires", () => {
    expect(worstSeverity([])).toBeNull();
    expect(worstSeverity([alert({ severity: "warning" }), alert({ severity: "critical" })])).toBe("critical");
  });

  it("words the headline for zero, one and many alerts", () => {
    expect(alertHeadline([])).toBe("No alert is firing");
    expect(alertHeadline([alert({})])).toBe("1 alert is firing");
    expect(alertHeadline([alert({}), alert({})])).toBe("2 alerts are firing");
  });
});

export type AlertStatus = "firing" | "resolved";

export type AlertSeverity = "critical" | "warning" | "none";

export interface Alert {
  fingerprint: string;
  status: AlertStatus;
  name: string;
  severity: AlertSeverity;
  instance: string | null;
  summary: string | null;
  reason: string | null;
  startsAt: string | null;
  receivedAt: string;
}

export interface AlertFeed {
  firing: Alert[];
  recent: Alert[];
}

export const emptyAlertFeed: AlertFeed = { firing: [], recent: [] };

import type { Alert, AlertSeverity } from "../Models/Alert";

const WEIGHT: Record<AlertSeverity, number> = { critical: 0, warning: 1, none: 2 };

export const bySeverity = (alerts: Alert[]): Alert[] =>
  [...alerts].sort(
    (left, right) =>
      WEIGHT[left.severity] - WEIGHT[right.severity] || right.receivedAt.localeCompare(left.receivedAt),
  );

export const worstSeverity = (alerts: Alert[]): AlertSeverity | null => {
  if (alerts.length === 0) {
    return null;
  }
  return bySeverity(alerts)[0].severity;
};

export const alertHeadline = (alerts: Alert[]): string => {
  if (alerts.length === 0) {
    return "No alert is firing";
  }
  return alerts.length === 1 ? "1 alert is firing" : `${alerts.length} alerts are firing`;
};

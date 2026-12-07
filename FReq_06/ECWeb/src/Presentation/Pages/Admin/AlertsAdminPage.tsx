import type { Alert } from "../../../Domain/Models/Alert";
import { alertHeadline, bySeverity } from "../../../Domain/Rules/alerts";
import { ALERT_REFRESH_MS, useAlerts, useClearAlerts } from "../../../Domain/UseCases/Alerts/useAlerts";
import { Button } from "../../Components/Button";
import { EmptyState, ErrorState, LoadingBlock } from "../../Components/Feedback";
import { useDocumentTitle } from "../../Hooks/useDocumentTitle";
import { capitalize, formatDateTime } from "../../format";

function AlertRow({ alert }: { alert: Alert }) {
  return (
    <div className="list-row" style={{ alignItems: "flex-start" }}>
      <span className="grow">
        <strong>{alert.name}</strong> {alert.instance ? <span className="muted">on {alert.instance}</span> : null}
        {alert.summary ? (
          <>
            <br />
            <span>{alert.summary}</span>
          </>
        ) : null}
        {alert.reason ? (
          <>
            <br />
            <span className="muted">Threshold: {alert.reason}</span>
          </>
        ) : null}
        <br />
        <span className="muted">{formatDateTime(alert.receivedAt)}</span>
      </span>
      <span className={`badge badge-${alert.severity}`}>{capitalize(alert.severity)}</span>
      <span className={`badge badge-${alert.status}`}>{capitalize(alert.status)}</span>
    </div>
  );
}

export function AlertsAdminPage() {
  useDocumentTitle("Alerts");
  const { feed, isLoading, error, refetch } = useAlerts();
  const clear = useClearAlerts();

  if (isLoading) {
    return <LoadingBlock />;
  }
  if (error && feed.recent.length === 0) {
    return <ErrorState error={error} onRetry={() => void refetch()} />;
  }

  const firing = bySeverity(feed.firing);

  return (
    <div className="stack" style={{ gap: 20 }}>
      <div className="page-header" style={{ marginBottom: 0 }}>
        <div className="stack" style={{ gap: 2 }}>
          <h1>Alerts</h1>
          <span className="muted">
            {alertHeadline(feed.firing)}. Refreshes every {ALERT_REFRESH_MS / 1000} seconds.
          </span>
        </div>
        <div className="row">
          <Button variant="outline" small icon="refresh" onClick={() => void refetch()}>
            Refresh
          </Button>
          <Button variant="outline" small icon="trash" onClick={() => clear.mutate()} disabled={feed.recent.length === 0}>
            Clear
          </Button>
        </div>
      </div>

      <section className="card">
        <div className="card-title">Firing now</div>
        {firing.length === 0 ? <p className="muted">Everything is quiet.</p> : null}
        {firing.map((alert) => (
          <AlertRow key={alert.fingerprint} alert={alert} />
        ))}
      </section>

      <section className="card">
        <div className="card-title">History</div>
        {feed.recent.length === 0 ? (
          <EmptyState title="No alert received yet" message="Alertmanager posts every firing and resolved alert to /api/v6/alerts/webhook." />
        ) : null}
        {feed.recent.map((alert) => (
          <AlertRow key={`${alert.fingerprint}-${alert.receivedAt}-${alert.status}`} alert={alert} />
        ))}
      </section>
    </div>
  );
}

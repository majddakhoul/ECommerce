import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { notify } from "../../../Services/Notifications";
import { emptyAlertFeed } from "../../Models/Alert";
import { useDependencies } from "../Dependencies";
import { keys } from "../queryKeys";

export const ALERT_REFRESH_MS = 5000;

export const useAlerts = (limit = 50) => {
  const { alerts } = useDependencies();
  const query = useQuery({
    queryKey: keys.alerts(limit),
    queryFn: () => alerts.feed(limit),
    refetchInterval: ALERT_REFRESH_MS,
  });

  return { feed: query.data ?? emptyAlertFeed, isLoading: query.isPending, error: query.error, refetch: query.refetch };
};

export const useClearAlerts = () => {
  const { alerts } = useDependencies();
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => alerts.clear(),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: keys.alertsRoot });
      notify.success("Alerts cleared");
    },
  });
};

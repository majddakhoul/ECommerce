import type { AlertFeed } from "../Models/Alert";

export interface AlertRepository {
  feed(limit?: number): Promise<AlertFeed>;
  clear(): Promise<void>;
}

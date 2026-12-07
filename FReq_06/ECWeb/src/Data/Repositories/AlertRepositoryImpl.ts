import type { AlertFeed } from "../../Domain/Models/Alert";
import type { AlertRepository } from "../../Domain/Repositories/AlertRepository";
import type { AlertApiDataSource } from "../DataSources/ApiDataSources";
import { toAlertFeed } from "../Mappers/mappers";

export class AlertRepositoryImpl implements AlertRepository {
  constructor(private readonly source: AlertApiDataSource) {}

  feed = async (limit = 50): Promise<AlertFeed> => toAlertFeed(await this.source.feed(limit));

  clear = () => this.source.clear();
}

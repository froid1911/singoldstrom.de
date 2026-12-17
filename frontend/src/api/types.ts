// Handgepflegte Typen der JSON-API (siehe src/Api/*Provider.php)

export interface LiveData {
  currentKw: number;
  timestamp: string | null;
  todayKwhSoFar: number;
  todayKwhForecast: number;
  yesterdayKwh: number;
  peakKwToday: number;
  greenCharging: boolean;
}

export interface Summary {
  pv: { installedKwp: number; unitCount: number; addedKwpThisYear: number; addedUnitsThisYear: number };
  storage: { capacityKwh: number; unitCount: number; addedKwhThisYear: number; addedUnitsThisYear: number };
  live: LiveData;
  year: number;
}

export interface GenerationPoint {
  time: string;
  kw: number;
  forecast: boolean;
}

export interface Generation {
  date: string;
  now: string;
  points: GenerationPoint[];
  previous: { time: string; kw: number }[];
  totals: { kwh: number; kwhSoFar: number; previousKwh: number; peakKw: number; peakTime: string | null };
}

export interface BuildoutYear {
  year: number;
  addedKwp: number;
  cumulativeKwp: number;
  addedUnits: number;
  cumulativeUnits: number;
  addedStorageKwh: number;
  cumulativeStorageKwh: number;
}

export interface Buildout {
  years: BuildoutYear[];
}

export interface SegmentRow {
  key: string;
  kwp: number;
  units: number;
  share: number;
}

export interface Segments {
  totalKwp: number;
  usage: SegmentRow[];
  location: SegmentRow[];
}

export interface ImportStatus {
  lastSuccessAt: string | null;
  lastRunAt: string | null;
  lastStatus: 'running' | 'success' | 'failed' | null;
}

export interface Meta {
  sources: { key: string; name: string; publisher: string; url: string; license: string }[];
  imports: { mastr: ImportStatus; charging: ImportStatus; irradiance: ImportStatus };
  assumptions: {
    performanceRatio: number;
    fallbackAzimuth: number;
    fallbackTilt: number;
    trackedTilt: number;
    trackedFactor: number;
    greenThreshold: number;
    fallbackShare: number;
    location: { latitude: number; longitude: number };
  };
}

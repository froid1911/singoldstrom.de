// Generated API types live in ./generated.ts (source: src/Api/Contract/ApiContract.php).
// Their types are re-exported below; types that the fork extends with upstream fields are combined further down.
import type * as Generated from './generated';

export type {
  AreaDetails,
  AreaInfo,
  AreaLevel,
  AreaSuggestion,
  Balcony,
  BestTimeDay,
  BestTimeHour,
  BestTimes,
  Buildout,
  BuildoutYear,
  ChargingStationFeature,
  ChargingStations,
  ChargingSummary,
  ChargingType,
  Co2Meta,
  Consumption,
  ConsumptionAssumptions,
  ConsumptionQuality,
  Equivalent,
  ErrorResponse,
  EvShare,
  EvSharePoint,
  EvShareSeries,
  Generation,
  GenerationPoint,
  HeatPump,
  HeatPumpDay,
  ImportStatus,
  InternalConsumptionResponse,
  InternalDailyResponse,
  InternalMigrationResponse,
  InternalPlace,
  InternalPlacesResponse,
  InternalRunResponse,
  LatestChanges,
  LiveData,
  MapCenter,
  Market,
  MarketDay,
  MarketMonth,
  MunicipalUnit,
  PlaceDetails,
  PlaceInfo,
  PlaceLevel,
  PlaceNearbyResponse,
  PlaceRefreshResponse,
  PlaceSearchResponse,
  PlaceSuggestion,
  PlacesResponse,
  PlzSuggestion,
  QuickPick,
  QuickPicksResponse,
  RecordDay,
  Records,
  ResolvedPlace,
  Review,
  ReviewMonth,
  ReviewSharePoint,
  ReviewYears,
  ScenarioConsumptionInfo,
  ScenarioConsumptionSource,
  SegmentRow,
  Segments,
  SourceEntry,
  StatusLevel,
  Summary,
  TrafficLightQuarter,
  TrafficLightValue,
  Wind,
  WindAssumptions,
  WindPoint,
} from './generated';

// Handgepflegte Typen der JSON-API (siehe src/Api/*Provider.php)

/** Kraft-Wärme-Kopplung der Stadt: installierte Leistung und Energieträger, keine Ertragsschätzung */
export interface MunicipalGenerationUnit {
  name: string | null;
  kw: number;
  commissionedYear: number | null;
  /** Energieträger laut MaStR, z. B. „Erdgas“ oder „Klärgas“ */
  fuel: string;
  renewable: boolean;
}

export type Municipal = Generated.Municipal & {
  generationUnits: MunicipalGenerationUnit[];
};

/** Arten auf der Anlagenkarte (Werte wie in der API) */
export type PlantKind = Generated.PlantKind | 'biomass' | 'thermal' | 'wind';

export type PlantFeature = Omit<Generated.PlantFeature, 'properties'> & {
  properties: Omit<Generated.PlantFeature['properties'], 'kind' | 'unitUrl'> & {
    kind: PlantKind;
    /** Energieträger einer Anlage mit Kraft-Wärme-Kopplung („Erdgas“, „Klärgas“), sonst null */
    fuel: string | null;
    /** nach dem Energieträger aus dem MaStR; null bei Speichern */
    renewable: boolean | null;
    /** Link auf die Anlage im Marktstammdatenregister; fehlt bei zusammengefassten oder alten Daten */
    unitUrl?: string | null;
  };
};

export type Plants = Omit<Generated.Plants, 'aggregate'> & {
  aggregate: Generated.Plants['aggregate'] & {
    /** Kraft-Wärme-Kopplung und Wind; Leistung null, wenn es zu wenige Anlagen sind */
    generation: { units: number; kw: number | null };
  };
};

export type SourceState = Generated.SourceState & {
  /** nur bei „hydro“: Hinweis auf nicht zugeordnete Anlagen */
  note?: string | null;
};

export type StatusResponse = Omit<Generated.StatusResponse, 'sources'> & {
  sources: SourceState[];
};

export type Scenario = Omit<Generated.Scenario, 'assumptions'> & {
  /** Ertrag eines gedachten Windrads je kW Nennleistung und Stunde (kWh); null, wenn das Wetterjahr keinen Wind enthält */
  windPerKw: number[] | null;
  assumptions: Generated.Scenario['assumptions'] & {
    /** null, wenn das Wetterjahr keinen Wind enthält */
    wind: { turbineKw: number; hubHeightM: number; maxTurbines: number; lossFactor: number } | null;
  };
};

export type Meta = Omit<Generated.Meta, 'assumptions'> & {
  assumptions: {
    performanceRatio: number;
    fallbackAzimuth: number;
    fallbackTilt: number;
    trackedTilt: number;
    trackedFactor: number;
    greenThreshold: number;
    fallbackShare: number;
    /** Energieträger, die als erneuerbar bzw. fossil zählen; alles andere gilt als unbekannt und nicht erneuerbar */
    energyCarriers: { renewable: string[]; fossil: string[] };
    location: Generated.MapCenter;
    consumption: Generated.ConsumptionAssumptions | null;
    hydro: HydroAssumptions;
    bestTimes: { weightRenewable: number; weightPrice: number; weightPv: number; windowHours: number };
    market: { minPricedShare: number };
    scenario: {
      roundTripEfficiency: number;
      fallbackSpecificYield: number;
      /** Gedachtes Windrad des Gedankenspiels: Kennlinie und Abschlag */
      wind: {
        turbineKw: number;
        hubHeightM: number;
        maxTurbines: number;
        shearExponent: number;
        cutInMs: number;
        ratedMs: number;
        cutOutMs: number;
        lossFactor: number;
        /** Volllaststunden, die das Modell für das Referenzjahr ergibt; null ohne Wind im Referenzjahr */
        fullLoadHours: number | null;
        referenceYear: number | null;
        /** Einordnung des Werts aus der Config */
        note: string | null;
      };
    };
  };
};

export interface CityMixGroup {
  /** chp-renewable: Kraft-Wärme-Kopplung mit Biomasse, Biogas, Klärgas; chp-fossil: alle übrige, vor allem Erdgas */
  key: 'solar' | 'hydro' | 'wind' | 'chp-renewable' | 'chp-fossil';
  label: string;
  /** Der Energieträger aus dem MaStR entscheidet, nicht der Anlagentyp */
  renewable: boolean;
  units: number;
  /** null, wenn die Gruppe zu klein ist und nicht alle ihre Anlagen einzeln auf der Anlagenkarte stehen */
  kw: number | null;
  share: number | null;
  /** nur bei Kraft-Wärme-Kopplung: Anlagen je Energieträger, nie eine Leistung */
  fuels?: { key: string; label: string; units: number }[];
}

/** GET /api/mix: installierte Leistung der Stadt nach Art der Erzeugung */
export interface CityMix {
  totalKw: number;
  /** nur Gruppen mit erneuerbarem Energieträger */
  renewableKw: number;
  renewableShare: number | null;
  groups: CityMixGroup[];
  solarNowKw: number | null;
  solarNowShareOfCapacity: number | null;
  /** Schätzung aus Abflusspegeln; null ohne Kalibrierung oder aktuelle Daten */
  hydroNowKw: number | null;
  minGroup: number;
  asOf: string | null;
}

export interface GridPriceHour {
  date: string;
  hour: number;
  price: number;
}

/** GET /api/grid/prices: Viertelstundenpreise der letzten 30 Tage und, sobald bekannt, von morgen; neuester Tag zuerst */
export interface GridPrices {
  unit: string;
  from: string;
  to: string;
  min: number | null;
  max: number | null;
  /** Untere Grenzen der Farbstufen in ct/kWh, aufsteigend (app.grid.price_steps) */
  steps: number[];
  /** Kennzahlen über die Tage bis heute (ohne morgen) */
  summary: {
    average: number | null;
    /** Stundenmittel; hour 13 = 13 bis 14 Uhr */
    cheapestHour: GridPriceHour | null;
    dearestHour: GridPriceHour | null;
    /** Jede Viertelstunde unter null zählt 0,25 */
    negativeHours: number;
  };
  /** Mittel je Viertelstunde über die Tage bis heute, dazu die Werte von heute */
  typicalDay: { slots: (number | null)[]; today: (number | null)[] };
  /** Schwelle der PV-Markierung als Anteil des Tagesmaximums (app.grid.price_sun_threshold) */
  sun: { threshold: number };
  days: {
    /** „JJJJ-MM-TT“ */
    date: string;
    /** „tomorrow“ steht nur dabei, wenn es für morgen schon Preise gibt, und dann an erster Stelle */
    kind: 'tomorrow' | 'today' | 'past';
    /** 1 = Montag … 7 = Sonntag */
    weekday: number;
    average: number | null;
    min: number | null;
    max: number | null;
    /** 96 Viertelstunden in Ortszeit, Index 0 = 00:00 Uhr; null = kein Wert */
    slots: (number | null)[];
    /** 24 Stundenmittel */
    hours: (number | null)[];
    /** Viertelstunden bzw. Stunden, in denen die geschätzte PV-Leistung der Stadt über der Schwelle lag */
    sunSlots: number[];
    sunHours: number[];
  }[];
  attribution: string;
}

export interface GridMixGroup {
  key: string;
  label: string;
  mw: number;
  share: number;
}

/** GET /api/grid/mix: Strommix Deutschland der jüngsten vollständigen Viertelstunde */
export interface GridMix {
  timestamp: string | null;
  totalMw: number | null;
  renewableShare: number | null;
  groups: GridMixGroup[];
  attribution: string;
}

/** GET /api/grid/frequency */
export interface GridFrequency {
  timestamp: string;
  hz: number;
  deviationMhz: number;
  minHz: number;
  maxHz: number;
  ageSeconds: number;
  scale: { minHz: number; maxHz: number; normalMhz: number; fullReserveMhz: number };
  attribution: string;
}

/** GET /api/now: die wichtigsten aktuellen Werte, flach; fehlende Werte sind null */
export interface Now {
  timestamp: string;
  pvKw: number | null;
  todayKwh: number | null;
  todayForecastKwh: number | null;
  installedKwp: number | null;
  /** Anteile von 0 bis 1 */
  selfSufficiencyNow: number | null;
  selfSufficiencyToday: number | null;
  priceCtKwh: number | null;
  trafficLight: 'green' | 'yellow' | 'red' | 'congestion' | null;
  attribution: string;
}

/** GET /api/openapi.json, soweit die Entwicklerseite es braucht */
export interface OpenApiDocument {
  openapi: string;
  info: { title: string };
  paths: Record<string, { get?: { summary?: string; parameters?: { name: string; in: string }[] } }>;
}

export interface HydroGauge {
  key: string;
  name: string;
  river: string;
  /** Ausbauabfluss aus der Kalibrierung; null = noch nicht kalibriert */
  designFlowM3s: number | null;
}

export interface HydroAssumptions {
  fullLoadHours: number;
  source: string;
  calibrationYears: number;
  maxAgeMinutes: number;
  gauges: HydroGauge[];
}

/** GET /api/hydro: geschätzte Leistung aller Wasserkraftanlagen aus den Abflusspegeln, nur als Summe */
export interface Hydro {
  /** false, solange ein Ausbauabfluss fehlt: dann gibt es keine Schätzung */
  calibrated: boolean;
  /** null ohne Kalibrierung, ohne Daten oder bei zu alten Daten */
  nowKw: number | null;
  shareOfCapacity: number | null;
  /** Anteil am geschätzten Verbrauch der Stadt (0–1) */
  consumptionShare: number | null;
  asOf: string | null;
  capacityKw: number;
  units: number;
  gauges: { key: string; name: string; river: string; source: 'hnd' | 'pegelonline' | 'glofas'; flowM3s: number | null; asOf: string | null }[];
  day: { date: string; points: { time: string; kw: number }[]; kwhSoFar: number };
  assumptions: HydroAssumptions;
}

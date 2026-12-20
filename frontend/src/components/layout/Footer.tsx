import { type ReactNode } from 'react';
import type { Meta } from '../../api/types';
import { useApi } from '../../hooks/useApi';
import { Logo } from './Logo';

export interface FooterProps {
  /** Datenstand, z. B. „MaStR: 14.12.2026“ – kommt aus /api/meta */
  dataStatus?: ReactNode;
  /** Zusätzliche Quellenzeilen (<li>), z. B. der CO₂-Faktor, sobald konfiguriert */
  extraSources?: ReactNode;
  /** Dynamische Verbrauchsquelle des Orts; ohne sie gilt der Standardort Schwabmünchen */
  consumptionSource?: ReactNode;
}

interface FooterLink {
  href: string;
  label: string;
}

const LINK_GROUPS: { title: string; links: FooterLink[] }[] = [
  {
    title: 'Entdecken',
    links: [
      { href: '/karte', label: 'Anlagenkarte' },
      { href: '/netz', label: 'Stromnetz' },
      { href: '/rueckblick', label: 'Jahresrückblick' },
      { href: '/daten', label: 'Daten' },
    ],
  },
  {
    title: 'Projekt',
    links: [
      { href: '/ueber', label: 'Über das Projekt' },
      { href: '/methodik', label: 'Methodik' },
      { href: '/status', label: 'Status' },
      { href: '/entwickler', label: 'API und Home Assistant' },
      { href: '/einbetten', label: 'Einbetten und Kiosk' },
      { href: '/meine-anlage', label: 'Meine Anlage fehlt?' },
    ],
  },
  {
    title: 'Rechtliches',
    links: [
      { href: '/impressum', label: 'Impressum' },
      { href: '/datenschutz', label: 'Datenschutz' },
    ],
  },
];

const LINK = 'underline underline-offset-2 hover:text-white';

function Label({ children }: { children: ReactNode }) {
  return <span className="font-semibold text-white">{children}</span>;
}

export function Footer({ dataStatus, extraSources, consumptionSource }: FooterProps) {
  const meta = useApi<Meta>('/api/meta');
  const catalogSources =
    meta.status === 'ok'
      ? meta.data.sources.filter((source) => source.inFooter !== false)
      : null;

  return (
    <footer className="mt-16 bg-hero pb-[env(safe-area-inset-bottom)] text-sm text-hero-muted">
      <div className="container-page py-12">
        <div className="grid grid-cols-[minmax(0,1fr)] gap-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
          <div className="max-w-sm space-y-4">
            <Logo />
            <p>Geschätzter Sonnenstrom für Schwabmünchen, berechnet aus öffentlichen Daten.</p>
            <p>Ein privates Projekt aus Schwabmünchen – kein offizielles Angebot der Stadt Schwabmünchen.</p>
          </div>
          <nav aria-label="Weitere Seiten" className="grid grid-cols-2 gap-8 sm:grid-cols-3">
            {LINK_GROUPS.map((group) => (
              <div key={group.title}>
                <h2 className="font-display text-base font-semibold text-white">{group.title}</h2>
                <ul className="mt-2">
                  {group.links.map((link) => (
                    <li key={link.href}>
                      <a className="inline-flex min-h-11 items-center hover:text-white hover:underline" href={link.href}>
                        {link.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </nav>
        </div>

        <div className="mt-10 border-t border-hero-line pt-8">
          <h2 className="font-display text-base font-semibold text-white">Quellen</h2>
          <ul className="mt-3 grid grid-cols-[minmax(0,1fr)] gap-x-10 gap-y-2.5 text-xs leading-relaxed md:grid-cols-2">
            {catalogSources !== null ? (
              catalogSources.map((source) => (
                <li key={source.key}>
                  <Label>{source.name}:</Label>{' '}
                  <a className={LINK} href={source.url}>
                    {source.publisher}
                  </a>
                  {`, ${source.license}${source.modified ? ', Daten verändert' : ''}`}
                </li>
              ))
            ) : (
              <li>{meta.status === 'loading' ? 'Quellen werden geladen …' : 'Quellen derzeit nicht verfügbar'}</li>
            )}
            {consumptionSource}
            {extraSources}
            <li>
              <Label>Karte:</Label> ©{' '}
              <a className={LINK} href="https://www.openstreetmap.org/copyright">
                OpenStreetMap
              </a>
              -Mitwirkende, ODbL
            </li>
          </ul>
          {dataStatus ? (
            <p className="mt-6 text-xs" data-testid="data-status">
              {dataStatus}
            </p>
          ) : null}
        </div>
      </div>
    </footer>
  );
}

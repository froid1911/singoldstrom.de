/** Lade- und Fehlerzustand einer Sektion */
export function Placeholder({ state, label, dark = false }: { state: 'loading' | 'error'; label: string; dark?: boolean }) {
  return (
    <div
      role={state === 'error' ? 'alert' : 'status'}
      className={`flex min-h-40 items-center justify-center rounded-card p-6 text-sm ${dark ? 'bg-hero-chart text-hero-muted' : 'card text-muted'}`}
    >
      {state === 'loading' ? `${label} wird geladen …` : `${label} konnte nicht geladen werden.`}
    </div>
  );
}

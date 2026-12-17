import { ProsePage } from './ProsePage';

export function NotFoundPage() {
  return (
    <ProsePage title="Seite nicht gefunden">
      <p>
        Diese Seite gibt es nicht. Zurück zum <a href="/">Dashboard</a>.
      </p>
    </ProsePage>
  );
}

import { useCallback, useEffect, useState } from 'react';
import { applyTheme, currentTheme, readStoredTheme, type Theme } from './theme';

export function useTheme(): { theme: Theme; toggle: () => void } {
  const [theme, setTheme] = useState<Theme>(currentTheme);

  // Ohne eigene Wahl dem System folgen, auch wenn es sich während des Besuchs ändert
  useEffect(() => {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const onChange = (event: MediaQueryListEvent): void => {
      if (readStoredTheme() === null) {
        const next: Theme = event.matches ? 'dark' : 'light';
        applyTheme(next, false);
        setTheme(next);
      }
    };
    media.addEventListener('change', onChange);
    return () => media.removeEventListener('change', onChange);
  }, []);

  const toggle = useCallback(() => {
    setTheme((previous) => {
      const next: Theme = previous === 'dark' ? 'light' : 'dark';
      applyTheme(next, true);
      return next;
    });
  }, []);

  return { theme, toggle };
}

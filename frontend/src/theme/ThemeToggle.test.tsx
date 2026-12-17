import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { THEME_STORAGE_KEY } from './theme';
import { ThemeToggle } from './ThemeToggle';

describe('ThemeToggle', () => {
  it('toggles between light and dark and stores the choice', async () => {
    document.documentElement.setAttribute('data-theme', 'light');
    render(<ThemeToggle />);

    const button = screen.getByRole('button', { name: 'Dunklen Modus einschalten' });
    await userEvent.click(button);
    expect(document.documentElement.getAttribute('data-theme')).toBe('dark');
    expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');

    await userEvent.click(screen.getByRole('button', { name: 'Hellen Modus einschalten' }));
    expect(document.documentElement.getAttribute('data-theme')).toBe('light');
  });

  it('follows system changes while no choice is stored', () => {
    let listener: ((event: MediaQueryListEvent) => void) | undefined;
    vi.spyOn(window, 'matchMedia').mockImplementation(
      (query: string) =>
        ({
          matches: false,
          media: query,
          addEventListener: (_: string, cb: (event: MediaQueryListEvent) => void) => {
            listener = cb;
          },
          removeEventListener: () => undefined,
        }) as unknown as MediaQueryList,
    );
    render(<ThemeToggle />);
    act(() => listener?.({ matches: true } as MediaQueryListEvent));
    expect(document.documentElement.getAttribute('data-theme')).toBe('dark');
    expect(screen.getByRole('button', { name: 'Hellen Modus einschalten' })).toBeInTheDocument();

    window.localStorage.setItem(THEME_STORAGE_KEY, 'dark');
    act(() => listener?.({ matches: false } as MediaQueryListEvent));
    expect(document.documentElement.getAttribute('data-theme')).toBe('dark');
  });
});

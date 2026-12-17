import { describe, expect, it, vi } from 'vitest';
import { applyTheme, currentTheme, readStoredTheme, systemTheme, THEME_STORAGE_KEY } from './theme';

function mockSystemDark(dark: boolean): void {
  vi.spyOn(window, 'matchMedia').mockImplementation(
    (query: string) =>
      ({
        matches: dark,
        media: query,
        addEventListener: () => undefined,
        removeEventListener: () => undefined,
      }) as unknown as MediaQueryList,
  );
}

describe('theme', () => {
  it('reads only valid stored values', () => {
    expect(readStoredTheme()).toBeNull();
    window.localStorage.setItem(THEME_STORAGE_KEY, 'dark');
    expect(readStoredTheme()).toBe('dark');
    window.localStorage.setItem(THEME_STORAGE_KEY, 'purple');
    expect(readStoredTheme()).toBeNull();
  });

  it('returns null when storage throws', () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new Error('blocked');
    });
    expect(readStoredTheme()).toBeNull();
  });

  it('follows the system preference', () => {
    mockSystemDark(true);
    expect(systemTheme()).toBe('dark');
    expect(currentTheme()).toBe('dark');
  });

  it('prefers data-theme, then storage', () => {
    mockSystemDark(false);
    window.localStorage.setItem(THEME_STORAGE_KEY, 'dark');
    expect(currentTheme()).toBe('dark');
    document.documentElement.setAttribute('data-theme', 'light');
    expect(currentTheme()).toBe('light');
  });

  it('applies and optionally persists', () => {
    applyTheme('dark', false);
    expect(document.documentElement.getAttribute('data-theme')).toBe('dark');
    expect(readStoredTheme()).toBeNull();
    applyTheme('light', true);
    expect(readStoredTheme()).toBe('light');
  });

  it('ignores storage errors when persisting', () => {
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new Error('quota');
    });
    expect(() => applyTheme('dark', true)).not.toThrow();
    expect(document.documentElement.getAttribute('data-theme')).toBe('dark');
  });
});

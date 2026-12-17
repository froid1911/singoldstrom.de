import { act, renderHook, waitFor } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { readThemeColors, useThemeColors } from './useThemeColors';

describe('useThemeColors', () => {
  it('falls back to the light design colors without CSS', () => {
    expect(readThemeColors().sun).toBe('#abc950');
  });

  it('reads CSS variables and follows theme switches', async () => {
    document.documentElement.style.setProperty('--sg-bar', '#111111');
    const { result } = renderHook(() => useThemeColors());
    expect(result.current.bar).toBe('#111111');

    act(() => {
      document.documentElement.style.setProperty('--sg-bar', '#5b7bd8');
      document.documentElement.setAttribute('data-theme', 'dark');
    });
    await waitFor(() => expect(result.current.bar).toBe('#5b7bd8'));
    document.documentElement.style.removeProperty('--sg-bar');
  });
});

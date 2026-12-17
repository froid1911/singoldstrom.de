import { ThemeToggle } from '../../theme/ThemeToggle';
import { Logo } from './Logo';

interface NavItem {
  href: string;
  label: string;
}

const NAV: NavItem[] = [
  { href: '/', label: 'Dashboard' },
  { href: '/#ladesaeulen', label: 'Ladesäulen' },
  { href: '/ueber', label: 'Über' },
];

export function Header({ path }: { path: string }) {
  return (
    <header className="bg-hero text-white">
      <div className="container-page flex flex-wrap items-center justify-between gap-4 py-5">
        <Logo />
        <div className="flex flex-wrap items-center gap-3">
          <nav aria-label="Hauptnavigation">
            <ul className="flex flex-wrap gap-1 rounded-full bg-hero-card p-1">
              {NAV.map((item) => {
                const current = item.href === path;
                return (
                  <li key={item.href}>
                    <a
                      href={item.href}
                      aria-current={current ? 'page' : undefined}
                      className={`inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors ${
                        current ? 'bg-white text-koenigsblau' : 'text-hero-muted hover:text-white'
                      }`}
                    >
                      {item.label}
                    </a>
                  </li>
                );
              })}
            </ul>
          </nav>
          <ThemeToggle />
        </div>
      </div>
    </header>
  );
}

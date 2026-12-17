import type { ReactNode } from 'react';

/** Rahmen für Textseiten (Über, Impressum, Datenschutz) */
export function ProsePage({ title, children }: { title: string; children: ReactNode }) {
  return (
    <>
      <div className="bg-hero pb-16 pt-6 text-white">
        <div className="container-page">
          <h1 className="font-display text-4xl font-semibold sm:text-5xl">{title}</h1>
        </div>
      </div>
      <div className="container-page -mt-10">
        <article className="card prose-sg max-w-3xl space-y-4 [&_h2]:pt-4 [&_h2]:text-h2 [&_h2]:font-semibold [&_a]:text-normal [&_a]:underline [&_ul]:list-disc [&_ul]:pl-6">
          {children}
        </article>
      </div>
    </>
  );
}

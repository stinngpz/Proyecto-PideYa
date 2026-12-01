const base = { fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round', viewBox: '0 0 24 24', 'aria-hidden': true };

export const Mas = ({ className = 'size-4' }) => (
    <svg {...base} className={className}><path d="M12 5v14M5 12h14" /></svg>
);

export const Menos = ({ className = 'size-4' }) => (
    <svg {...base} className={className}><path d="M5 12h14" /></svg>
);

export const Papelera = ({ className = 'size-5' }) => (
    <svg {...base} className={className}>
        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />
    </svg>
);

export const Check = ({ className = 'size-8' }) => (
    <svg {...base} strokeWidth={2.2} className={className}><path d="m5 13 4 4L19 7" /></svg>
);

export const Candado = ({ className = 'size-5' }) => (
    <svg {...base} className={className}><rect x="5" y="11" width="14" height="9" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></svg>
);

import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 64 64"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...props}
        >
            <circle cx="32" cy="32" r="31" className="fill-brand-badge" />
            <g transform="translate(32 33) scale(0.74) translate(-36 -34)">
                <path
                    className="fill-brand-mark"
                    d="M14 58C11 42 11 24 21 15C27 9 36 9 41 14L45 20L56 23C60 24 61.5 27.5 60.5 31C59.5 34 56.5 35.5 52 35.5L45 36.5C40 40.5 34.5 42.5 32.5 47L33 58Z"
                />
                <path
                    className="stroke-brand-badge"
                    d="M25.5 14.5C19.5 20 17 31 19.5 45"
                    fill="none"
                    strokeWidth={2.8}
                    strokeLinecap="round"
                />
                <circle
                    cx="38"
                    cy="20.5"
                    r="2.3"
                    className="fill-brand-badge"
                />
                <circle
                    cx="58.6"
                    cy="27.6"
                    r="3.8"
                    className="fill-brand-gold"
                />
            </g>
        </svg>
    );
}

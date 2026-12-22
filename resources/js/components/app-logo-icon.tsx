import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 32 32"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            stroke="currentColor"
            strokeWidth={2.4}
            strokeLinecap="round"
            {...props}
        >
            <path d="M16 3a13 13 0 1 0 13 13" />
            <path d="M16 9a7 7 0 1 0 7 7" />
            <path d="M16 16 26 6" />
            <circle cx="16" cy="16" r="1.6" fill="currentColor" stroke="none" />
        </svg>
    );
}

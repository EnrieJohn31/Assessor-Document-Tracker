import type { ImgHTMLAttributes } from 'react';

// Decorative by default because the municipality or app name always sits beside it.
export default function AppLogoIcon({
    alt = '',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            {...props}
            src="/images/lgu-cortes-logo.png"
            width={202}
            height={202}
            alt={alt}
        />
    );
}

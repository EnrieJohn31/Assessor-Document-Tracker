import type { ImgHTMLAttributes } from 'react';

type BagongPilipinasLogoProps = ImgHTMLAttributes<HTMLImageElement> & {
    onDark?: boolean;
};

// The official lettering is dark blue. Dark backgrounds use a copy with white lettering.
export default function BagongPilipinasLogo({
    onDark = false,
    ...props
}: BagongPilipinasLogoProps) {
    return (
        <img
            {...props}
            src={
                onDark
                    ? '/images/bagong-pilipinas-logo-on-dark.png'
                    : '/images/bagong-pilipinas-logo.png'
            }
            width={400}
            height={373}
            alt="Bagong Pilipinas"
        />
    );
}

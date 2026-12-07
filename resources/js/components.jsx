import React from 'react';
import { shopHref } from './api';

export function Link({ href, children, ...props }) {
    return (
        <a href={shopHref(href)} {...props}>
            {children}
        </a>
    );
}

export function Notice({
    children,
    type = 'error',
    retry,
}) {
    return (
        <div
            className={`notice ${type}`}
            role={type === 'error' ? 'alert' : 'status'}
        >
            <span>{children}</span>

            {retry && (
                <button
                    type="button"
                    className="text-button"
                    onClick={retry}
                >
                    Coba kembali
                </button>
            )}
        </div>
    );
}

export function Busy({ children = 'Menyiapkan halaman…' }) {
    return (
        <div className="loading" role="status">
            <span className="loading-mark" aria-hidden="true" />
            {children}
        </div>
    );
}
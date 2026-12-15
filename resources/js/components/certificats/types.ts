/** Types partagés des pages du module Certificats. */
export interface CertificateRow {
    ulid: string;
    number: string;
    code: string;
    title: string;
    holder_name: string;
    kind: 'certificate' | 'attendance';
    kind_label: string;
    hours: string | null;
    score: string | null;
    issued_at: string;
    status: 'valid' | 'revoked';
    status_label: string;
    status_tone: string;
    verify_url: string;
}

export interface Option {
    value: string;
    label: string;
}

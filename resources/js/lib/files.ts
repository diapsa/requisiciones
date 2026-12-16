/**
 * What a file field accepts. The server validates the same; checking it here tells the user before uploading.
 */
export type AcceptedFiles = {
    types: string[];
    extensions: string[];
    /** How the formats are named to the user. */
    formats: string;
    maxMegabytes: number;
};

export const documentFiles: AcceptedFiles = {
    types: ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
    extensions: ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
    formats: 'PDF, JPG, PNG o WEBP',
    maxMegabytes: 10,
};

export const photoFiles: AcceptedFiles = {
    types: ['image/jpeg', 'image/png', 'image/webp'],
    extensions: ['jpg', 'jpeg', 'png', 'webp'],
    formats: 'JPG, PNG o WEBP',
    maxMegabytes: 10,
};

export const signatureFiles: AcceptedFiles = {
    types: ['image/png', 'image/jpeg'],
    extensions: ['png', 'jpg', 'jpeg'],
    formats: 'PNG o JPG',
    maxMegabytes: 2,
};

export const xmlFiles: AcceptedFiles = {
    types: ['application/xml', 'text/xml'],
    extensions: ['xml'],
    formats: 'XML',
    maxMegabytes: 10,
};

const bytesPerMegabyte = 1024 * 1024;

const sizeFormatter = new Intl.NumberFormat('es-MX', {
    maximumFractionDigits: 1,
});

/**
 * "1.4 MB", or "320 KB" for the small ones.
 */
export function formatFileSize(bytes: number): string {
    return bytes >= bytesPerMegabyte
        ? `${sizeFormatter.format(bytes / bytesPerMegabyte)} MB`
        : `${Math.max(Math.round(bytes / 1024), 1)} KB`;
}

/**
 * The value of the accept attribute of the input.
 */
export function acceptAttribute({ types, extensions }: AcceptedFiles): string {
    return [...types, ...extensions.map((extension) => `.${extension}`)].join(
        ',',
    );
}

/**
 * Why the file cannot be uploaded, or null when it can. Dropping a file skips the accept attribute, and some phones
 * give the photo without its type or without its extension, so either one is enough.
 */
export function fileProblem(
    file: File,
    { types, extensions, formats, maxMegabytes }: AcceptedFiles,
): string | null {
    const extension = file.name.split('.').pop()?.toLowerCase() ?? '';

    if (!types.includes(file.type) && !extensions.includes(extension)) {
        return `Ese archivo no se puede subir. Debe ser ${formats}.`;
    }

    if (file.size > maxMegabytes * bytesPerMegabyte) {
        return `El archivo pesa ${formatFileSize(file.size)} y el máximo es de ${maxMegabytes} MB.`;
    }

    return null;
}

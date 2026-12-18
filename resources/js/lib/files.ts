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

/**
 * The photo as a JPEG whose longest side is at most maxSide pixels, so a phone photo of 3 to 8 MB uploads as a few
 * hundred KB. The original is kept when the browser cannot read it or the smaller one would not weigh less.
 */
export async function shrinkPhoto(
    file: File,
    maxSide = 1920,
    quality = 0.8,
): Promise<File> {
    let bitmap: ImageBitmap;

    try {
        bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
    } catch {
        return file;
    }

    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas
        .getContext('2d')
        ?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', quality),
    );

    if (!blob || blob.size >= file.size) {
        return file;
    }

    const name = file.name.replace(/\.[^.]+$/, '') || 'foto';

    return new File([blob], `${name}.jpg`, {
        type: 'image/jpeg',
        lastModified: file.lastModified,
    });
}

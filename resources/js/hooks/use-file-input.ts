import { useEffect, useRef, useState } from 'react';
import type { ChangeEvent, DragEvent as ReactDragEvent } from 'react';
import { acceptAttribute, fileProblem, shrinkPhoto } from '@/lib/files';
import type { AcceptedFiles } from '@/lib/files';

type SelectedFile = {
    file: File;
    /** Only lives in this browser, to show the file before uploading it. */
    url: string;
};

function carriesFiles(transfer: DataTransfer | null): boolean {
    return transfer?.types.includes('Files') ?? false;
}

function putFile(input: HTMLInputElement, file: File | undefined): void {
    const transfer = new DataTransfer();

    if (file) {
        transfer.items.add(file);
    }

    input.files = transfer.files;
}

/**
 * A file input that also takes the file dragged over its area, checks it and keeps a preview. The file stays in the
 * input, so the form sends it like any other field. A file that cannot be uploaded never replaces the chosen one.
 * With shrink, a photo is made smaller in the browser before it is uploaded, and its weight is checked after that.
 */
export function useFileInput(
    accepted: AcceptedFiles,
    {
        disabled,
        onFile,
        shrink = false,
    }: {
        disabled: boolean;
        onFile?: (file: File | undefined) => void;
        shrink?: boolean;
    },
) {
    const inputRef = useRef<HTMLInputElement>(null);
    const [selected, setSelected] = useState<SelectedFile | null>(null);
    const [problem, setProblem] = useState<string | null>(null);
    const [isDraggingOver, setIsDraggingOver] = useState(false);
    const selectedUrl = selected?.url;

    useEffect(
        () => () => {
            if (selectedUrl) {
                URL.revokeObjectURL(selectedUrl);
            }
        },
        [selectedUrl],
    );

    /* A file dropped outside the area would open in the tab and lose what the form has. */
    useEffect(() => {
        function ignoreStrayFile(event: DragEvent) {
            if (event.defaultPrevented || !carriesFiles(event.dataTransfer)) {
                return;
            }

            event.preventDefault();

            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'none';
            }
        }

        window.addEventListener('dragover', ignoreStrayFile);
        window.addEventListener('drop', ignoreStrayFile);

        return () => {
            window.removeEventListener('dragover', ignoreStrayFile);
            window.removeEventListener('drop', ignoreStrayFile);
        };
    }, []);

    /** Goes through the input's own change, so the dialog around the form also knows there is something to save. */
    function changeFile(file: File | undefined) {
        if (inputRef.current) {
            putFile(inputRef.current, file);
            inputRef.current.dispatchEvent(
                new Event('change', { bubbles: true }),
            );
        }
    }

    return {
        selected,
        problem,
        isDraggingOver,
        openPicker: () => inputRef.current?.click(),
        clear: () => {
            changeFile(undefined);
            inputRef.current?.focus();
        },
        inputProps: {
            ref: inputRef,
            type: 'file' as const,
            accept: acceptAttribute(accepted),
            disabled,
            onChange: (event: ChangeEvent<HTMLInputElement>) => {
                const input = event.target;
                const file = input.files?.[0];
                const previousFile = selected?.file;
                const foundProblem = file
                    ? fileProblem(
                          file,
                          shrink
                              ? { ...accepted, maxMegabytes: Infinity }
                              : accepted,
                      )
                    : null;

                setProblem(foundProblem);

                if (foundProblem) {
                    putFile(input, previousFile);

                    return;
                }

                setSelected(
                    file ? { file, url: URL.createObjectURL(file) } : null,
                );
                onFile?.(file);

                if (!file || !shrink) {
                    return;
                }

                void shrinkPhoto(file).then((smaller) => {
                    /* Another photo was chosen meanwhile. */
                    if (input.files?.[0] !== file) {
                        return;
                    }

                    const sizeProblem = fileProblem(smaller, accepted);

                    if (sizeProblem) {
                        setProblem(sizeProblem);
                        putFile(input, previousFile);
                        setSelected(
                            previousFile
                                ? {
                                      file: previousFile,
                                      url: URL.createObjectURL(previousFile),
                                  }
                                : null,
                        );
                        onFile?.(previousFile);

                        return;
                    }

                    if (smaller !== file) {
                        putFile(input, smaller);
                        setSelected({
                            file: smaller,
                            url: URL.createObjectURL(smaller),
                        });
                    }
                });
            },
        },
        dropAreaProps: {
            onDragOver: (event: ReactDragEvent) => {
                if (disabled || !carriesFiles(event.dataTransfer)) {
                    return;
                }

                event.preventDefault();
                event.dataTransfer.dropEffect = 'copy';
                setIsDraggingOver(true);
            },
            onDragLeave: (event: ReactDragEvent) => {
                if (
                    !event.currentTarget.contains(
                        event.relatedTarget as Node | null,
                    )
                ) {
                    setIsDraggingOver(false);
                }
            },
            onDrop: (event: ReactDragEvent) => {
                setIsDraggingOver(false);

                if (disabled || !carriesFiles(event.dataTransfer)) {
                    return;
                }

                event.preventDefault();

                if (event.dataTransfer.files.length > 1) {
                    setProblem('Suelta un solo archivo.');

                    return;
                }

                changeFile(event.dataTransfer.files[0]);
            },
        },
    };
}

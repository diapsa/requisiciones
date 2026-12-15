import * as DialogPrimitive from "@radix-ui/react-dialog"
import { XIcon } from "lucide-react"
import * as React from "react"

import { Button } from "@/components/ui/button"
import { cn } from "@/lib/utils"

/** Tells the dialog that something was typed or chosen in its form. */
const MarkDirtyContext = React.createContext<() => void>(() => {})

/**
 * Closing it by hand (Esc, the X or a DialogClose) asks first when its form has unsaved changes. After saving, the
 * page closes it through `open`, which never asks.
 */
function Dialog({
  open: openProp,
  onOpenChange,
  children,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Root>) {
  const [ownOpen, setOwnOpen] = React.useState(false)
  const open = openProp ?? ownOpen
  const isDirty = React.useRef(false)
  const [isConfirming, setIsConfirming] = React.useState(false)

  function changeOpen(nextOpen: boolean) {
    setOwnOpen(nextOpen)
    onOpenChange?.(nextOpen)
  }

  const markDirty = React.useCallback(() => {
    isDirty.current = true
  }, [])

  /* Saving can close it while the question is on screen, so both start over each time it opens or closes. */
  const [wasOpen, setWasOpen] = React.useState(open)

  if (wasOpen !== open) {
    setWasOpen(open)
    setIsConfirming(false)
  }

  React.useEffect(() => {
    isDirty.current = false
  }, [open])

  return (
    <DialogPrimitive.Root
      data-slot="dialog"
      open={open}
      onOpenChange={(nextOpen) => {
        if (!nextOpen && isDirty.current) {
          setIsConfirming(true)
          return
        }

        changeOpen(nextOpen)
      }}
      {...props}
    >
      <MarkDirtyContext.Provider value={markDirty}>
        {children}
      </MarkDirtyContext.Provider>
      <DialogPrimitive.Root open={isConfirming} onOpenChange={setIsConfirming}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>¿Cerrar sin guardar?</DialogTitle>
            <DialogDescription>
              Se perderá lo que capturaste.
            </DialogDescription>
          </DialogHeader>
          <DialogFooter>
            <DialogPrimitive.Close asChild>
              <Button type="button" variant="outline">
                Seguir editando
              </Button>
            </DialogPrimitive.Close>
            <Button
              type="button"
              variant="destructive"
              onClick={() => {
                setIsConfirming(false)
                changeOpen(false)
              }}
            >
              Cerrar sin guardar
            </Button>
          </DialogFooter>
        </DialogContent>
      </DialogPrimitive.Root>
    </DialogPrimitive.Root>
  )
}

function DialogTrigger({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Trigger>) {
  return <DialogPrimitive.Trigger data-slot="dialog-trigger" {...props} />
}

function DialogPortal({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Portal>) {
  return <DialogPrimitive.Portal data-slot="dialog-portal" {...props} />
}

function DialogClose({
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Close>) {
  return <DialogPrimitive.Close data-slot="dialog-close" {...props} />
}

function DialogOverlay({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Overlay>) {
  return (
    <DialogPrimitive.Overlay
      data-slot="dialog-overlay"
      className={cn(
        "data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 fixed inset-0 z-50 bg-brand-navy/60 dark:bg-black/70",
        className
      )}
      {...props}
    />
  )
}

function DialogContent({
  className,
  children,
  keepOpenOnOutsideClick = false,
  onInteractOutside,
  onInput,
  onChange,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Content> & {
  /** For dialogs with a form: nothing typed is lost by a click outside, or by closing it without confirming. */
  keepOpenOnOutsideClick?: boolean
}) {
  const markDirty = React.useContext(MarkDirtyContext)

  return (
    <DialogPortal data-slot="dialog-portal">
      <DialogOverlay />
      <DialogPrimitive.Content
        data-slot="dialog-content"
        onInteractOutside={(event) => {
          if (keepOpenOnOutsideClick) {
            event.preventDefault()
          }

          onInteractOutside?.(event)
        }}
        onInput={(event) => {
          if (keepOpenOnOutsideClick) {
            markDirty()
          }

          onInput?.(event)
        }}
        onChange={(event) => {
          if (keepOpenOnOutsideClick) {
            markDirty()
          }

          onChange?.(event)
        }}
        className={cn(
          "bg-popover text-popover-foreground data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 fixed top-[50%] left-[50%] z-50 grid w-full max-w-[calc(100%-2rem)] translate-x-[-50%] translate-y-[-50%] gap-4 rounded-xl border p-6 shadow-2xl duration-200 sm:max-w-lg",
          className
        )}
        {...props}
      >
        {children}
        <DialogPrimitive.Close className="ring-offset-background focus:ring-ring data-[state=open]:bg-accent data-[state=open]:text-muted-foreground absolute top-3 right-3 flex size-8 items-center justify-center rounded-md opacity-70 transition-opacity hover:opacity-100 focus:ring-2 focus:ring-offset-2 focus:outline-hidden disabled:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4">
          <XIcon />
          <span className="sr-only">Cerrar</span>
        </DialogPrimitive.Close>
      </DialogPrimitive.Content>
    </DialogPortal>
  )
}

function DialogHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-header"
      className={cn("flex flex-col gap-2 text-center sm:text-left", className)}
      {...props}
    />
  )
}

function DialogFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="dialog-footer"
      className={cn(
        "flex flex-col-reverse gap-2 sm:flex-row sm:justify-end",
        className
      )}
      {...props}
    />
  )
}

function DialogTitle({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Title>) {
  return (
    <DialogPrimitive.Title
      data-slot="dialog-title"
      className={cn("text-lg leading-none font-semibold", className)}
      {...props}
    />
  )
}

function DialogDescription({
  className,
  ...props
}: React.ComponentProps<typeof DialogPrimitive.Description>) {
  return (
    <DialogPrimitive.Description
      data-slot="dialog-description"
      className={cn("text-muted-foreground text-sm", className)}
      {...props}
    />
  )
}

export {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogOverlay,
  DialogPortal,
  DialogTitle,
  DialogTrigger,
}

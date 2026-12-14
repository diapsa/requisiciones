import * as LabelPrimitive from "@radix-ui/react-label"
import * as React from "react"

import { cn } from "@/lib/utils"

/**
 * The asterisk of a field that has to be answered. Screen readers already hear "required" from the field itself.
 */
function RequiredMark() {
  return (
    <span aria-hidden="true" className="ms-0.5 text-destructive-foreground">
      *
    </span>
  )
}

function Label({
  className,
  required = false,
  children,
  ...props
}: React.ComponentProps<typeof LabelPrimitive.Root> & {
  /** Mark the field as one that has to be answered; optional fields carry no mark. Not with asChild. */
  required?: boolean
}) {
  return (
    <LabelPrimitive.Root
      data-slot="label"
      className={cn(
        "text-sm leading-none font-medium select-none group-data-[disabled=true]:pointer-events-none group-data-[disabled=true]:opacity-50 peer-disabled:cursor-not-allowed peer-disabled:opacity-50",
        className
      )}
      {...props}
    >
      {required ? (
        <>
          {children}
          <RequiredMark />
        </>
      ) : (
        children
      )}
    </LabelPrimitive.Root>
  )
}

export { Label, RequiredMark }

import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import { Slot } from "radix-ui"

import { cn } from "@/lib/utils"

const badgeVariants = cva(
  "inline-flex items-center justify-center rounded-full border border-transparent px-2.5 py-0.5 text-xs font-semibold leading-4 w-fit whitespace-nowrap shrink-0 [&>svg]:size-3 gap-1 [&>svg]:pointer-events-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive transition-[color,box-shadow] overflow-hidden",
  {
    variants: {
      variant: {
        default: "bg-primary text-primary-foreground [a&]:hover:bg-primary/90",
        soft: "bg-secondary-container/20 text-secondary border-transparent [a&]:hover:bg-secondary-container/30",
        success: "bg-success-container text-on-success-container border-transparent",
        warning: "bg-warning-container text-on-warning-container border-transparent",
        info: "bg-secondary-container/20 text-secondary border-transparent",
        status: "bg-surface-variant text-muted-foreground border-transparent",
        secondary:
          "bg-muted text-foreground border-transparent [a&]:hover:bg-muted/80",
        destructive:
          "bg-error-container text-on-error-container border-transparent focus-visible:ring-destructive/20 dark:focus-visible:ring-destructive/40",
        outline:
          "border-border-strong text-foreground [a&]:hover:bg-muted",
        ghost: "[a&]:hover:bg-muted [a&]:hover:text-foreground",
        link: "text-secondary underline-offset-4 [a&]:hover:underline",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

function Badge({
  className,
  variant = "default",
  asChild = false,
  ...props
}: React.ComponentProps<"span"> &
  VariantProps<typeof badgeVariants> & { asChild?: boolean }) {
  const Comp = asChild ? Slot.Root : "span"

  return (
    <Comp
      data-slot="badge"
      data-variant={variant}
      className={cn(badgeVariants({ variant }), className)}
      {...props}
    />
  )
}

export { Badge, badgeVariants }

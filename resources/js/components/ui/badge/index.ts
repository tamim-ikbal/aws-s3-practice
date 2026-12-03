import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Badge } from "./Badge.vue"

/**
 * Raised & Well chip. Colour only ever comes from the 8px swatch, never the fill.
 */
export const badgeVariants = cva(
  "chip w-fit shrink-0 [&>svg]:size-3 [&>svg]:pointer-events-none",
  {
    variants: {
      variant: {
        default: "",
        secondary: "",
        brand: "",
        ok: "",
        info: "",
        warn: "",
        destructive: "",
        outline: "border-dashed bg-transparent shadow-none text-ink-2",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  },
)

export const badgeSwatch: Partial<Record<NonNullable<BadgeVariants["variant"]>, string>> = {
  brand: "s-brand",
  ok: "s-ok",
  info: "s-info",
  warn: "s-warn",
  destructive: "s-bad",
  secondary: "s-neutral",
}

export type BadgeVariants = VariantProps<typeof badgeVariants>

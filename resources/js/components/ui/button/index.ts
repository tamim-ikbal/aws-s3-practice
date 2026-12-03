import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Button } from "./Button.vue"

/**
 * Raised & Well buttons: primary is the brand gradient with glow (one per view),
 * outline is the default secondary, danger is a tint, never solid red.
 */
export const buttonVariants = cva(
  "press inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-[10px] border border-transparent text-[13px] font-medium leading-none select-none disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-brand focus-visible:ring-[3px] focus-visible:ring-brand/25",
  {
    variants: {
      variant: {
        default: "btn-primary",
        destructive: "bg-bad-tint text-bad hover:bg-bad/18",
        outline:
          "bg-transparent text-ink border-ink/20 hover:bg-ink/6 hover:border-ink/35",
        secondary:
          "bg-transparent text-ink border-ink/20 hover:bg-ink/6 hover:border-ink/35",
        ghost: "bg-transparent text-ink-2 hover:bg-muted hover:text-ink",
        link: "text-brand underline-offset-4 hover:text-brand-hover hover:underline",
      },
      size: {
        "default": "h-9 px-3 max-md:h-11",
        "xs": "h-6 rounded-lg px-2 text-xs gap-1",
        "sm": "h-8 px-2.5 text-[12.5px] gap-1 max-md:h-10",
        "lg": "h-10 px-4 text-sm",
        "icon": "size-8 rounded-lg",
        "icon-sm": "size-7 rounded-lg",
        "icon-lg": "size-10",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>

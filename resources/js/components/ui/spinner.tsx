import { Loader2Icon } from "lucide-react"

import { useTranslations } from "@/lib/i18n"
import { cn } from "@/lib/utils"

function Spinner({ className, ...props }: React.ComponentProps<"svg">) {
  const { __ } = useTranslations()

  return (
    <Loader2Icon
      role="status"
      aria-label={__("Loading")}
      className={cn("size-4 animate-spin", className)}
      {...props}
    />
  )
}

export { Spinner }

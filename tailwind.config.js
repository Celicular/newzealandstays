/** @type {import('tailwindcss').Config} */
export default {
  darkMode: ["class", "html.dark"],
  content: ["./index.html", "./src/**/*.{js,jsx}"],
  theme: {
    extend: {
      fontFamily: {
        sans: "var(--font-sans)",
        serif: "var(--font-serif)",
      },
      colors: {
        "deep-forest": "var(--deep-forest)",
        "alpine-mist": "var(--alpine-mist)",
        "soft-stone": "var(--soft-stone)",
        "warm-sand": "var(--warm-sand)",
        "muted-gold": "var(--muted-gold)",
        "glacier-blue": "var(--glacier-blue)",
        "charcoal-moss": "var(--charcoal-moss)",
        // Semantic tokens
        background: "var(--background)",
        foreground: "var(--foreground)",
        card: "var(--card)",
        "card-foreground": "var(--card-foreground)",
        primary: "var(--primary)",
        "primary-foreground": "var(--primary-foreground)",
        secondary: "var(--secondary)",
        "secondary-foreground": "var(--secondary-foreground)",
        muted: "var(--muted)",
        "muted-foreground": "var(--muted-foreground)",
        accent: "var(--accent)",
        "accent-foreground": "var(--accent-foreground)",
        destructive: "var(--destructive)",
        "destructive-foreground": "var(--destructive-foreground)",
        border: "var(--border)",
      },
      ringColor: {
        DEFAULT: "var(--ring)",
      },
      borderRadius: {
        lg: "calc(var(--radius) - 2px)",
        md: "calc(var(--radius) - 4px)",
        sm: "calc(var(--radius) - 6px)",
      },
    },
  },
  plugins: [],
};

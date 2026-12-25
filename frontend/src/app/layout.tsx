import type { Metadata } from "next";
import { Alata, Instrument_Sans, Red_Hat_Mono } from "next/font/google";
import { ThemeProvider } from "@/components/theme-provider";
import "./globals.css";

const alata = Alata({
  subsets: ["latin"],
  weight: "400",
  display: "swap",
  variable: "--font-alata",
});

const instrumentSans = Instrument_Sans({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  display: "swap",
  variable: "--font-instrument-sans",
});

const redHatMono = Red_Hat_Mono({
  subsets: ["latin"],
  weight: ["400", "500", "600"],
  display: "swap",
  variable: "--font-red-hat-mono",
});

export const metadata: Metadata = {
  title: "SGA | IES Nuevo Horizonte",
  description: "Sistema de Gestión Académica para alumnos y docentes.",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html
      lang="es"
      suppressHydrationWarning
      className={`${alata.variable} ${instrumentSans.variable} ${redHatMono.variable}`}
    >
      <body className="font-sans antialiased bg-background text-foreground selection:bg-primary/15 selection:text-primary">
        <ThemeProvider
          attribute="class"
          defaultTheme="system"
          enableSystem
          disableTransitionOnChange
        >
          <a
            href="#contenido-principal"
            className="sr-only fixed left-4 top-4 z-[100] rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground focus:not-sr-only"
          >
            Saltar al contenido principal
          </a>
          {children}
        </ThemeProvider>
      </body>
    </html>
  );
}

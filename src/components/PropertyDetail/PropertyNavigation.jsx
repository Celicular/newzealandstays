import { useState, useEffect } from "react";
import { motion } from "motion/react";

export function PropertyNavigation({
  sections,
  activeSection,
  onSectionClick,
}) {
  const [isStuck, setIsStuck] = useState(false);

  useEffect(() => {
    const handleScroll = () => {
      // Detect if nav has stuck to viewport (scrolled past ~80px back button area)
      setIsStuck(window.scrollY > 80);
    };

    window.addEventListener("scroll", handleScroll, { passive: true });
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  return (
    <div
      className={`sticky top-0 z-40 w-full bg-background border-b border-border transition-all duration-300 ${
        isStuck ? "shadow-lg" : ""
      }`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Desktop Navigation */}
        <div className="hidden md:flex items-center py-4 gap-8 overflow-x-auto">
          {sections.map((section) => (
            <button
              key={section.id}
              onClick={() => onSectionClick(section.id)}
              className={`whitespace-nowrap font-medium transition-colors duration-200 relative pb-3 text-sm ${
                activeSection === section.id
                  ? "text-foreground"
                  : "text-muted-foreground hover:text-foreground"
              }`}
            >
              {section.label}
              {activeSection === section.id && (
                <motion.div
                  layoutId="underline"
                  className="absolute bottom-0 left-0 right-0 h-0.5 bg-accent"
                  transition={{ duration: 0.3 }}
                />
              )}
            </button>
          ))}
        </div>

        {/* Mobile Navigation Dropdown */}
        <div className="md:hidden py-4">
          <select
            value={activeSection}
            onChange={(e) => onSectionClick(e.target.value)}
            className="w-full px-4 py-2 bg-card text-foreground border border-border rounded-lg focus:outline-none focus:ring-2 focus:ring-accent"
          >
            {sections.map((section) => (
              <option key={section.id} value={section.id}>
                {section.label}
              </option>
            ))}
          </select>
        </div>
      </div>
    </div>
  );
}

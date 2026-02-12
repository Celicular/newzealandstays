import { motion } from "motion/react";
import { AlertCircle, Check, X } from "lucide-react";

export function PropertyRules({ propertyData, onViewAll }) {
  const hasRules = propertyData.rules || propertyData.house_rules;
  if (!hasRules) return null;

  const predefinedRules =
    propertyData.rules?.predefined || propertyData.rules_predefined || {};
  const customRules =
    propertyData.rules?.custom || propertyData.rules_custom || [];

  const rulesList = [
    { key: "pets_allowed", label: "Pets Allowed", icon: Check },
    { key: "no_smoking", label: "No Smoking", icon: X },
    { key: "no_parties", label: "No Parties", icon: X },
    { key: "no_loud_noise", label: "No Loud Noise", icon: X },
  ].filter((rule) => predefinedRules[rule.key] !== undefined);

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        House Rules
      </h2>

      {/* Predefined Rules */}
      {rulesList.length > 0 && (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
          {rulesList.map((rule, idx) => {
            const Icon = rule.icon;
            const isAllowed = predefinedRules[rule.key];

            return (
              <motion.div
                key={idx}
                initial={{ opacity: 0, x: -20 }}
                whileInView={{ opacity: 1, x: 0 }}
                viewport={{ once: true }}
                transition={{ delay: idx * 0.1 }}
                className={`flex items-center gap-3 p-4 rounded-lg ${
                  isAllowed
                    ? "bg-green-100/20 dark:bg-green-500/10 border border-green-200/30 dark:border-green-500/20"
                    : "bg-red-100/20 dark:bg-red-500/10 border border-red-200/30 dark:border-red-500/20"
                }`}
              >
                <Icon
                  className={`w-5 h-5 flex-shrink-0 ${isAllowed ? "text-green-600 dark:text-green-400" : "text-red-600 dark:text-red-400"}`}
                />
                <span className="text-foreground font-medium text-sm md:text-base">
                  {rule.label}
                </span>
              </motion.div>
            );
          })}
        </div>
      )}

      {/* Custom Rules */}
      {customRules.length > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="space-y-3"
        >
          <h3 className="text-xl font-serif text-foreground mb-4">
            Additional Rules
          </h3>
          {customRules.slice(0, 3).map((rule, idx) => (
            <motion.div
              key={idx}
              initial={{ opacity: 0, x: -20 }}
              whileInView={{ opacity: 1, x: 0 }}
              viewport={{ once: true }}
              transition={{ delay: idx * 0.1 }}
              className="flex items-start gap-3 p-4 bg-secondary/50 dark:bg-secondary/30 rounded-lg border border-border/50"
            >
              <AlertCircle className="w-5 h-5 text-accent mt-0.5 flex-shrink-0" />
              <p className="text-foreground text-sm">
                {typeof rule === "string" ? rule : rule.rule}
              </p>
            </motion.div>
          ))}
          {customRules.length > 3 && (
            <button
              onClick={onViewAll}
              className="mt-4 text-accent hover:text-accent/80 font-medium transition-colors"
            >
              View All {customRules.length} Rules →
            </button>
          )}
        </motion.div>
      )}

      {/* Description */}
      {propertyData.house_rules && (
        <motion.div
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="mt-8 p-6 bg-secondary/30 dark:bg-secondary/20 rounded-lg border border-border/50"
        >
          <h3 className="text-lg font-serif text-foreground mb-3">
            House Rules
          </h3>
          <p className="text-foreground/80 text-sm leading-relaxed">
            {propertyData.house_rules}
          </p>
        </motion.div>
      )}
    </motion.section>
  );
}

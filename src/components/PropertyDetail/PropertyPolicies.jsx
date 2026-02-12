import { motion } from "motion/react";
import { Shield, FileText } from "lucide-react";

export function PropertyPolicies({ cancellation, policies, onViewAll }) {
  const cancellationText = {
    strict:
      "Full refund 48 hours before check-in. 50% refund 48 hours to 7 days before. No refund within 48 hours.",
    moderate:
      "Full refund up to 14 days before check-in. 50% refund within 14 days before check-in.",
    flexible: "Full refund up to 7 days before check-in.",
    non_refundable: "No refunds after booking confirmation.",
  };

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Policies
      </h2>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Cancellation Policy */}
        {cancellation && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-6 border border-border/50"
          >
            <div className="flex items-center gap-3 mb-4">
              <Shield className="w-6 h-6 text-accent" />
              <h3 className="text-xl font-serif text-foreground">
                Cancellation Policy
              </h3>
            </div>
            <div className="space-y-3">
              <div className="inline-block px-4 py-2 bg-accent/20 text-accent rounded-full text-sm font-medium capitalize mb-4">
                {cancellation.type?.replace(/_/g, " ")}
              </div>
              <p className="text-foreground/80 text-sm leading-relaxed">
                {cancellation.description ||
                  cancellationText[cancellation.type] ||
                  "See cancellation policy details for more information."}
              </p>
            </div>
          </motion.div>
        )}

        {/* Additional Policies */}
        {policies?.custom_policies && policies.custom_policies.length > 0 && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: 0.1 }}
            className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-6 border border-border/50"
          >
            <div className="flex items-center gap-3 mb-4">
              <FileText className="w-6 h-6 text-accent" />
              <h3 className="text-xl font-serif text-foreground">
                Additional Policies
              </h3>
            </div>
            <ul className="space-y-2">
              {policies.custom_policies.map((policy, idx) => (
                <li
                  key={idx}
                  className="flex items-start gap-2 text-foreground/80 text-sm"
                >
                  <span className="text-accent mt-1">•</span>
                  <span>
                    {typeof policy === "string" ? policy : policy.policy}
                  </span>
                </li>
              ))}
            </ul>
          </motion.div>
        )}
      </div>

      {/* View All Button */}
      {(policies?.custom_policies?.length > 0 || cancellation) && (
        <motion.button
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          onClick={onViewAll}
          className="mt-8 text-accent hover:text-accent/80 font-medium transition-colors"
        >
          View All Policies →
        </motion.button>
      )}
    </motion.section>
  );
}

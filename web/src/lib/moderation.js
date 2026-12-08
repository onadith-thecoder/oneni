// Shared wording for chat moderation: the reasons a message can be reported for, and the child helplines.
// The keys must match app/Support/ReportCategories.php on the API.

export const reportCategories = [
  { value: 'harassment', label: 'Bullying or harassment', hint: 'Rude, threatening or hurtful towards someone' },
  { value: 'inappropriate', label: 'Inappropriate or unsafe', hint: 'Adult, violent or dangerous content' },
  { value: 'spam', label: 'Spam or advertising', hint: 'Selling something or unwanted links' },
  { value: 'child_safety', label: 'Child safety concern', hint: 'A child may be unsafe or at risk' },
  { value: 'other', label: 'Something else', hint: 'It breaks the rules in another way' },
]

export function categoryLabel(value) {
  return reportCategories.find((c) => c.value === value)?.label ?? 'Not given'
}

// Sri Lanka: police emergency line and the National Child Protection Authority 24-hour child helpline.
export const helplines = { police: '119', childHelpline: '1929' }

/**
 * Classification Colors Constant
 * 
 * Standardized color scheme for classification badges across the application.
 * Used by both Blade components and JavaScript-generated badges.
 */
export const CLASSIFICATION_COLORS = {
    'simple': {
        bg: 'bg-green-100',
        text: 'text-green-800',
        border: 'border-green-300',
        label: 'Simple',
        htmlBadge: '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Simple</span>',
    },
    'complex': {
        bg: 'bg-yellow-100',
        text: 'text-yellow-800',
        border: 'border-yellow-300',
        label: 'Complex',
        htmlBadge: '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Complex</span>',
    },
    'highly_technical': {
        bg: 'bg-red-100',
        text: 'text-red-800',
        border: 'border-red-300',
        label: 'Highly Technical',
        htmlBadge: '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Highly Technical</span>',
    },
};

/**
 * Get color classes for a classification
 * @param {string} classification - The classification value (simple, complex, highly_technical)
 * @returns {Object} Color configuration object
 */
export function getClassificationColorClasses(classification) {
    return CLASSIFICATION_COLORS[classification] || {
        bg: 'bg-gray-100',
        text: 'text-gray-800',
        border: 'border-gray-300',
        label: 'Unknown',
        htmlBadge: '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>',
    };
}

/**
 * Get HTML badge for a classification
 * @param {string} classification - The classification value
 * @returns {string} HTML span element for the badge
 */
export function getClassificationHtmlBadge(classification) {
    return CLASSIFICATION_COLORS[classification]?.htmlBadge || 
           '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>';
}

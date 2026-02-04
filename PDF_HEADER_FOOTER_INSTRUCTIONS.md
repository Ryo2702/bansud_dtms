# PDF Header and Footer Setup Instructions

## Where to Place Images

Place your header and footer images in the following location:

```
/home/ryo/project/dtms01/public/images/
```

### Required Files:

1. **header.png** - Municipality header with logo and title
   - Recommended size: 1000px width × 80-120px height
   - Format: PNG (transparent background recommended)
   - Location: `/home/ryo/project/dtms01/public/images/header.png`

2. **footer.png** - Footer with contact information or additional details
   - Recommended size: 1000px width × 60-80px height
   - Format: PNG (transparent background recommended)
   - Location: `/home/ryo/project/dtms01/public/images/footer.png`

## How It Works

The PDF export will:
- **Automatically detect** if header.png and footer.png exist
- **Display the header** at the top of the PDF (if header.png exists)
- **Display the footer** at the bottom of the PDF (if footer.png exists)
- **Continue working normally** if images don't exist (no errors)

## Header Placement

The header appears:
- At the **top** of the document
- With a bottom border separating it from content
- Maximum height of 80px to prevent taking too much space
- Centered alignment

## Footer Placement

The footer appears:
- At the **bottom** of the document
- With a top border separating it from content
- Maximum height of 60px
- Centered alignment

## Image Format Requirements

- **Format**: PNG preferred (supports transparency)
- **Alternative**: JPG also supported
- **Resolution**: 72-150 DPI recommended for PDFs
- **Color mode**: RGB

## Testing

After placing the images:

1. Go to the Admin Reports page
2. Select filters and click "Generate Report"
3. Click "Export to PDF"
4. The PDF will include your header and footer images

## Troubleshooting

**If images don't appear:**

1. Check file names are exactly: `header.png` and `footer.png`
2. Verify they are in: `/home/ryo/project/dtms01/public/images/`
3. Check file permissions: `chmod 644 header.png footer.png`
4. Clear cache: `php artisan cache:clear`

**If images are too large or small:**

- Adjust the max-height in the CSS (currently 80px for header, 60px for footer)
- Edit `/home/ryo/project/dtms01/app/Exports/TransactionReportPdfExport.php`
- Look for `.pdf-header img` and `.pdf-footer img` styles

## Example Using Existing Logo

If you want to use the existing municipality logo temporarily:

```bash
cd /home/ryo/project/dtms01/public/images/
cp logo/mayor.jpg header.png
```

Then create your proper header image with text and logo as needed.

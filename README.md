# This project has moved to IAra-slr

> **This repository is no longer maintained.** Development continues at **[github.com/robsonsilvalopes/iara-slr](https://github.com/robsonsilvalopes/iara-slr)**.

## Why it moved

This repository started as a fork of [AI LitReview](https://github.com/Deizepe/AI_LitReview), a web-based tool for AI-assisted Systematic Literature Reviews (SLRs). It has since changed a great deal, and it now has a desktop version as well. A new name, **IAra-slr**, makes it clear that this is a separate project and not an official version by the original authors.

The main changes since the fork:

- **Desktop app** for Windows and Linux that works with no server and no account
- **Sync** between the web and desktop versions, to review in pairs
- **Study search** on IEEE Xplore, Scopus, OpenAlex, and PubMed, plus BibTeX and RIS import
- **Open-access PDFs** found by DOI, and full text converted to Markdown
- **Sample calibration** of the AI in the initial selection
- **Quality assessment** of the included studies
- **Extraction evidence**, showing where in the article each answer came from
- **PRISMA 2020** flow diagram and checklist
- **Question frameworks** such as PICO, PICOC, PCC, and SPIDER

## Where to find everything

| What | Where |
|------|-------|
| Web app | [iara-slr/web](https://github.com/robsonsilvalopes/iara-slr/tree/main/web) |
| Desktop app | [iara-slr/desktop](https://github.com/robsonsilvalopes/iara-slr/tree/main/desktop) |
| Sync API contract | [iara-slr/sync-api](https://github.com/robsonsilvalopes/iara-slr/tree/main/sync-api) |
| Questions and bug reports | [iara-slr/issues](https://github.com/robsonsilvalopes/iara-slr/issues) |

The commit history of this repository was kept in the new one. To get the current version:

```bash
git clone https://github.com/robsonsilvalopes/iara-slr.git
```

## Credits and citation

AI LitReview was created by Anderson Deizepe, Katia Romero Felizardo, and Roberto Pereira. If you use this project in research, please cite their paper:

> Anderson Deizepe, Katia Romero Felizardo, and Roberto Pereira. *AI LitReview: A Web-Based Tool for AI-Assisted Systematic Literature Reviews.* 40th Brazilian Symposium on Software Engineering (SBES 2026).

## License

[MIT](LICENSE), keeping the copyright of the original authors.

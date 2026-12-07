# Symfony Beelab Edition

Symfony skeleton with a predefined Docker setup.

## Start a new project

Clone or `composer create-project beelab/symfony-beelab yourDir`, open it with Claude Code
and run `/bootstrap`. The skill in [.claude/skills/bootstrap](.claude/skills/bootstrap)
takes a project name, swaps the `customize` placeholder everywhere, rewrites the package
metadata, resets git and brings the stack up.

Doing it by hand: follow the [wiki](https://github.com/Bee-Lab/symfony-beelab/wiki).

Project conventions (layout, Doctrine XML mappings, no dotenv, lint gate) are in
[CLAUDE.md](CLAUDE.md), which stays in the generated project.

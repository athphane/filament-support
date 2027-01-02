#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
mkdir -p build/benchmark
# Load the released classes alongside the working tree in a separate namespace.
for src in Actions/ResourceAction Actions/EditResourceAction Actions/ViewOnWebsiteAction Tables/Columns/MultiInfoColumn; do
    git show "v1.6.0:src/$src.php" | sed 's/^namespace Athphane/namespace Baseline\\Athphane/' > "build/benchmark/${src##*/}.php"
done
git show 'v1.7.0:src/Support/StatusTabs.php' | sed 's/^namespace Athphane/namespace Baseline\\Athphane/' > build/benchmark/StatusTabs.php
for src in Modifiers/FilamentActions Enums/ActionAppearance Support/{ActionDefaults,FormActionDefaults,ModalActionDefaults,StandardActionDefaults}; do
    git show "v1.8.0:src/$src.php" | sed -E 's/^(namespace|use) Athphane/\1 Baseline\\Athphane/' > "build/benchmark/$(basename "$src").php"
done
git show 'v1.8.1:src/Tables/Columns/MultiInfoColumn.php' | sed 's/^namespace Athphane/namespace Released181\\Athphane/' > build/benchmark/MultiInfo181.php

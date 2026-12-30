# Benchmark

On 30 December 2026 we compared version `0.3.0` of the sanitizer with version `0.2.0` on one desktop. The results
describe these inputs on this machine. They are not a comparison with other libraries.

## Results

All 11 cases of the suite ran in both versions and returned the same output. `0.3.0` renames the namespace and changes
nothing else under `src/`, and no case executes more instructions than in `0.2.0`: every difference rounds to 0.0%. The
`tally` job fails a pull request that goes more than 3% above its base, with a wider limit for `harbor-proof` and
`discarded-markup`.

Instructions are counted by [Tally](https://github.com/phpstan/tally) under Valgrind. The same code gives the same count
in every run, so a difference of a fraction of one percent is real. Time is the mode of ten iterations in
[PHPBench](https://github.com/phpbench/phpbench), in **microseconds** for one document. Its relative standard deviation
was between 0.7% and 3.2% in these runs, and the times of this unchanged code differ by up to 2.9%, so a time difference
below about 3% is noise. Memory is the peak heap that Tally reports.

| Case                     | Inputs | Instr. before | Instr. after | Instr. | µs before | µs after |  Time | Memory |
| ------------------------ | -----: | ------------: | -----------: | -----: | --------: | -------: | ----: | -----: |
| `attribute-heavy`        |      1 |      37.170 M |     37.170 M |  +0.0% |   3,909.0 |  3,998.9 | +2.3% |  +0.0% |
| `discarded-markup`       |      1 |       6.831 M |      6.831 M |  +0.0% |     689.6 |    695.5 | +0.9% |  +0.0% |
| `harbor-proof`           |      1 |       423.1 K |      423.1 K |  +0.0% |      54.1 |     53.8 | -0.5% |  +0.0% |
| `large-document`         |      1 |     165.800 M |    165.800 M |  +0.0% |  17,919.1 | 17,731.2 | -1.0% |  +0.0% |
| `long-path-data`         |      1 |      18.780 M |     18.780 M |  +0.0% |   1,626.7 |  1,647.6 | +1.3% |  +0.0% |
| `medium-icon`            |      1 |       5.036 M |      5.036 M |  +0.0% |     518.9 |    523.7 | +0.9% |  +0.0% |
| `rejected-by-parser`     |      1 |       771.4 K |      771.4 K |  +0.0% |      61.5 |     61.0 | -0.8% |  +0.0% |
| `rejected-dtd`           |      1 |        11.5 K |       11.5 K |  +0.0% |       1.2 |      1.2 | +2.9% |  +0.0% |
| `rejected-element-limit` |      1 |      14.580 M |     14.580 M |  +0.0% |   1,243.3 |  1,233.5 | -0.8% |  +0.0% |
| `seed-cabinet`           |      1 |       477.0 K |      476.9 K |  -0.0% |      61.4 |     60.4 | -1.5% |  +0.0% |
| `small-icon`             |      1 |       207.2 K |      207.2 K |  +0.0% |      25.6 |     25.6 | -0.0% |  +0.0% |

## What the cases do

Every case is one call to `Sanitizer::sanitize()` with a document built from fixed arithmetic, without randomness or the
clock. The "Inputs" column is the number of documents, one in each case. Every call gets its own copy of the document,
so it pays for the UTF-8 check as a new input does.

- `small-icon`, `medium-icon` and `large-document` are icons and documents of 260 bytes, 7 KiB and 200 KiB that keep
  every attribute.
- `long-path-data` is one path with 25 KiB of path data, and `attribute-heavy` has 2,500 attributes on 192 shapes.
- `discarded-markup` is an editor export that is mostly metadata, styles and scripts that the policy discards.
- `harbor-proof` and `seed-cabinet` are the two hand-written fixtures of the tests.
- `rejected-dtd`, `rejected-element-limit` and `rejected-by-parser` return `false`: for a DTD, for one element more than
  the limit, and for malformed XML.

The [testing guide](testing.md#benchmarks-tally-and-phpbench) describes the suite and how to run it.

## Software

| Component | Version                                                            |
| --------- | ------------------------------------------------------------------ |
| PHP       | `8.6.0` (CLI, NTS), OPcache enabled in shared memory, JIT disabled |
| PCRE      | `10.44`, with its JIT                                              |
| libxml    | `2.15.4`                                                           |
| Tally     | `1.0.2`                                                            |
| PHPBench  | `1.7.1`                                                            |
| Kernel    | Linux `7.3`                                                        |
| CPU       | AMD Ryzen 5 5600X, 6 cores                                         |

Both tools use the configuration of the repository (`tally.php`, `phpbench.json`).

## How the versions were compared

The `0.3.0` numbers come from a copy of the working tree of the release. For `0.2.0` we took the `src/` directory of the
tag without changes. The benchmark files are the same ones in the old namespace, and the Composer autoloader of that
copy maps the old namespace to its `src/`. Both copies have the same dependencies. The suite checks the outcome of every
document before it measures, in both versions, and we also compared the complete output of all documents.

```bash
vendor/bin/tally run
vendor/bin/phpbench run --report=aggregate --iterations=10
```

The benchmark class declares five iterations; we ran ten, each after one warm-up, with 200 revolutions for the small
documents and 10 for the large ones. Tally ran once for each version: its counts do not vary between runs.

Both copies are in directories whose paths have the same length. The location of the code alone changed the time of
`large-document` by several percent between two directories, with the same code and the same instructions.

## Measurement limits

- One machine and one PHP version. Instruction counts depend on the PHP build, so other builds give other absolute
  numbers; the differences between the two versions are what carries over.
- The sanitizer is measured alone. Reading the file and writing the page that shows the icon are not included.
- The memory column does not include the memory that libxml allocates for the parsed document.
- JIT was disabled, as in the CI jobs. With JIT enabled the numbers would differ.
- Instruction counts do not see cache misses or branch prediction. Tally's cycle estimate does in part, and it is in the
  job summary of every pull request, not in this table.

[Back to documentation](../README.md#documentation)

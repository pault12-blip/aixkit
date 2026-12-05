#!/usr/bin/perl 

my $file = "SPOOL/output.out";

open my $fh, '<', $file or die "Cannot open $file: $!";
my $content = do { local $/; <$fh> };
close $fh;

my @patterns = (
    qr/^\s*(?:sub|def|function|class|package|import|use|require)\s+[\w:.]+/m,
    qr/^\s*#include\s*[<"]/m,
    qr/\b(?:if|elsif|else if|while|for|foreach|switch)\s*\(.*\)\s*\{/s,
    qr/\breturn\b[^\n]*;/,
    qr/[\$\@\%]\w+\s*=[^=]/,
    qr/\b(?:int|char|float|double|void|bool|var|let|const|String)\s+\w+\s*[=;(]/,
    qr/(?:=>|->|::|\+\+|&&|\|\|)/,
    qr/;\s*$/m,
    qr/\{\s*$/m,
    qr/\b(?:print|printf|echo|puts|console\.log|System\.out)\b/,
);

my $conso = "mini";
my $hits = grep { $content =~ $_ } @patterns;
$conso = "opus5" if $hits >= 2;

my $summary = 
`./lll $conso  "Consolidate the final version. At the end print VERSIONS CONSOLIDATED: N <<1>>" SPOOL/output.out 2>&1`;

print "SUMMARY:\n$summary\n";

open my $fh, '>', 'SPOOL/output.out' or die "Cannot open SPOOL/output.out: $!";
print $fh $summary;
close $fh;


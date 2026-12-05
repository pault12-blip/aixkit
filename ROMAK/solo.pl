#!/usr/bin/perl 


my $file = "SPOOL/input.in";

open my $fh, '<', $file or die "Cannot open $file: $!";
my $content = do { local $/; <$fh> };
close $fh;
print "SOLO-CONTENT:\n$content\n";

my $conso = "gemini";

my $summary = 
`./lll $conso $file 2>&1`;

print "SOLO-SUMMARY:\n$summary\n";

open my $fh, '>', 'SPOOL/output.out' or die "Cannot open SPOOL/output.out: $!";
print $fh $summary;
close $fh;


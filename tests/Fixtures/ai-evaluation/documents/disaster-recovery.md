# Disaster Recovery Procedure

Critical application databases are backed up every six hours. Encrypted copies
are retained for thirty days in a secondary region.

For a severe outage, the incident commander declares recovery mode, freezes
deployments, verifies the most recent backup checksum, and restores PostgreSQL
before restarting queue workers. The recovery-time objective is four hours and
the recovery-point objective is six hours.
